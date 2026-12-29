# NATOPERA — Production Support & Continuous Improvement
**V1.0.1 · Support framework + first log review**

---

## 0 · Scope note — read first

I have **no access to a live production system**, and across this engagement no
pilot school onboarded and no path was browser-verified. So there is no real
usage stream, no production error feed, no failed-payment queue for me to monitor.
I will not fabricate uptime, active-user counts or incident data.

What is **real and reviewed** here:
- the local `writable/logs` (66 files) — the one genuine error source available
- the accumulated, confirmed known-issues from all prior phases → the backlog

Everything labelled *template* below is a framework to run against the real system
once it is reachable, not a report of observed production data.

---

## 1 · Production Health Report

### Log review — the one real finding

I analysed all 66 local log files. The historically dominant errors are **already
fixed** and no longer occur:

| Error | Historical count | Root cause | Status |
|---|---|---|---|
| `Unknown column 'p.payment_method'` | 673 | query used `payment_method`; real column is `method` | ✅ fixed — 0 in current code, 0 in latest log |
| `Unknown column 'o.total_amount'` | 568 | used `total_amount`; real column is `payable_amount` | ✅ fixed — 0 current |
| `Unknown column 'rental_price'` | 30 | used `rental_price`; real is `rental_fee` | ✅ fixed — 0 current |

**Confirmed:** current code references none of these columns (0 files each), and
the most recent log (`log-2026-07-23`) contains **no CRITICAL/ERROR entries**.
These 1,241 log lines are historical, dated `2026-07-05` — before this
engagement's query corrections.

### Residual log noise (not production issues)

The remaining CRITICAL entries (`Payslip::getPayslipById`, `Task::updateStatus`,
`epms_*` tables, `Class "Database" not found`, `authApi` filter) are all from
**legacy/dead controllers with 0 routes** — confirmed unreachable in prior phases.
They pollute the log but cannot fire in production because nothing routes to them.

> **Maintenance note:** these dead controllers/models (`Payslip`, `Task`,
> `WorkPool`, `ClientLinks`, `Overtime`, `Leaves`, EPMS `Project*`/`WorkType`)
> should be removed to stop them polluting logs and future scans — a cleanup
> task, not a production fix. Listed in the backlog (BL-09).

**Verdict:** current codebase log-clean. No confirmed live error.

---

## 2 · Issue Summary

| Confirmed production issues | 0 |
|---|---|
| Historical errors (already fixed) | 3 query-column bugs |
| Dead-controller log noise | ~8 controllers |
| Open from prior phases (operational) | Brevo rotation, browser verification |

No new confirmed defect to triage. The two open items are the RC1 carry-overs
(Blocker A: key rotation; Blocker B: staging browser pass), neither an
application bug.

---

## 3 · Performance Review

From the V1.3.008 audit (unchanged — no schema/query changes since):
- **Indexing is production-grade** — every large table has `tenant_id` + composite
  indexes on real query shapes; EXPLAIN confirmed `type=ref`, no scans.
- **One growth risk:** ~8 high-volume listings load unbounded (Payments, Invoices,
  SchoolAttendance…). Invisible at beta scale; a growth blocker, not a launch one.
- **No measured bottleneck** at current data volume (largest table ~1,540 rows).

**Recommendation:** monitor page timings once real data accrues; paginate the
listings before any school exceeds ~5,000 records (BL-01).

---

## 4 · Security Review

All fixes from the security phases verified present this phase (lint-clean):
- CSRF enforced globally — live-verified 403 without token
- Auth backdoor removed
- Tenant isolation swept across all 81 id-methods; 3 IDOR fixed via `scope_owns()`
- Upload extension allow-lists (products, class materials)
- XSS-clean

**Open (operational, not code):** rotate the Brevo key still sitting in local
`.env`; confirm production `.env` (HTTPS, secure cookies) on the server.

**Ongoing monitor (template):** `login_failed` spikes, any `nato_security_events`
row, CSRF 403 clusters — daily first week (query in §Monitoring).

---

## 5 · User Feedback Summary

**None available** — no pilot has run. Collection templates are ready in
`BETA-EXECUTION.md §3` (per-role, 5 questions each). This section populates once
real schools are onboarded.

---

## 6 · Enhancement Backlog (genuine — from accumulated known issues)

Grouped for future releases. **Not implemented** (out of scope this phase).

### v1.1 — stability & scale
| ID | Item | Severity | Source |
|---|---|---|---|
| BL-01 | Paginate high-volume listings (Payments, Invoices, Attendance) | Med | Perf audit |
| BL-02 | Row-lock rental availability (issue/return race) | Med | Perf audit |
| BL-03 | Automate log rotation/cleanup cron | Low | Beta ops |
| BL-09 | Remove dead legacy controllers/models (Payslip, Task, EPMS…) | Low | This phase |

### v1.2 — completeness
| ID | Item | Severity | Source |
|---|---|---|---|
| BL-04 | Multi-word Help search (token split, not literal phrase) | Low | Help phase |
| BL-05 | Contextual Help for ~57 remaining secondary screens | Low | Help phase |
| BL-06 | Rental "due tomorrow" / "overdue" scheduled notifications | Low | V1.2-003 |
| BL-07 | Rental allocation by size/colour (not FIFO) | Low | V1.2-004 |

### v2.0 — deferred (explicitly out of beta scope)
| ID | Item |
|---|---|
| BL-08 | Server-side QR/barcode generation (remove CDN dependency) |
| — | New modules (AI, analytics, workflow redesigns) — deferred per mandate |

---

## 7 · Maintenance Recommendations

1. **Log rotation** — CI4 rotates by date, never deletes; add cron/logrotate now
   (BL-03), or `writable/logs` grows unbounded (66 files already).
2. **Dead-code cleanup** — remove the 0-route legacy controllers (BL-09) to stop
   log noise and shrink the attack/scan surface.
3. **Backup discipline** — nightly `mysqldump` + separate `uploads/` backup;
   test a restore before relying on it.
4. **Cron health** — verify `ops:run` shows non-zero "Reached" (scheduled
   notifications depend on it).
5. **Monitoring cadence** — daily first week, then weekly, using the queries below.

**Daily health query (real, run against production):**
```sql
SELECT action, COUNT(*) FROM nato_audit_logs
WHERE created_at >= CURDATE() GROUP BY action ORDER BY 2 DESC;
-- watch: login_failed spikes, payment_* at zero on a school-day
```

---

## 8 · Monthly Health Review (template)

```
NATOPERA Production Health — Month N
────────────────────────────────────
Active users:        admins / teachers / parents / students
System uptime:       % (from host monitoring)
Bugs:                opened / resolved, by severity
Performance:         slowest page (p95); any timeout
Security incidents:  nato_security_events count; login_failed pattern
Email delivery:      Brevo success %
Feature requests:    new this month → backlog (§6)
User satisfaction:   pulse 1–5 per role
────────────────────────────────────
Overall:             Stable / Improving / Degrading
Recommendation:      Continue / Intervene
```

---

## 9 · Readiness for the next development phase

**Codebase: ready.** Log-clean, security-verified, well-indexed, backlog
prioritised. No confirmed production defect.

**But the readiness gate is unchanged from RC1 and I won't paper over it:**
the "successfully deployed to production" premise cannot be confirmed from here.
Before *continuous improvement* is meaningful, two things from RC1 must actually
have happened —

1. Brevo key rotated; production `.env` set
2. **Staging browser verification (UAT §1) completed** — still never performed

Once real production is live and generating the logs/feedback this framework
targets, this report becomes data-driven rather than template. Until then, the
honest status is: **engineering-ready, awaiting a confirmed live deployment and
the outstanding browser pass** before real production support can begin.

**No new feature development recommended** until the platform has run a stable
pilot — which aligns with this phase's own mandate.
