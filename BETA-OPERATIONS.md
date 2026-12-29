# NATOPERA — Closed Beta Operations Framework
**V1.3.010 · Beta execution, monitoring & exit criteria**

> Operations only. No feature work, no redesign. This governs how the pilot is
> run, watched, and judged ready (or not) for Production Launch.

---

## 0 · Carry-over gates (must be closed on day 0)

These are open from V1.3.009 and block the pilot starting, not just launch:

- [ ] **Brevo API key rotated** — the committed key in `.env` is exposed
- [ ] **Sensitive files removed from the server** — `final.zip` (contains `.env`),
      `application.sql`, `output.html`, `routes_dump.txt`, `qa_crawler.php`
- [ ] **Production `.env` set** — `CI_ENVIRONMENT=production`, HTTPS + secure cookies
- [ ] **UAT Plan §1 (Critical Path) passed on staging** — CSRF/AJAX, enrolment
      screen, Help icons. *Nothing has been browser-verified since V1.2-003.*

Also: bump the `VERSION` file (currently `1.0.0`, stale) to the beta tag.

---

## 1 · Monitoring plan

All monitors read sources **that already exist** — no new instrumentation.

| Signal | Source | Watch for | Cadence |
|---|---|---|---|
| App / PHP / DB errors | `writable/logs/log-YYYY-MM-DD.log` | any `CRITICAL`; repeated `ERROR` | daily tail |
| **Auth failures** | `nato_audit_logs` action=`login_failed` | spike from one IP/account (brute force) | daily |
| Security events | `nato_security_events` | any entry | daily |
| **CSRF regressions** | web-server access log | cluster of `403` on POST | daily (first week: 2×) |
| Email delivery | Brevo dashboard + `log` on send failure | bounces, sender rejections | daily first week |
| Payments | `nato_audit_logs` `payment_recorded` / `payment_submitted` | verifications stuck pending; refund errors | daily |
| Attendance | app + error log | save failures; wrong-session marks | on report |
| Rentals | app | deposit/refund mismatch; stuck reservations | on report |
| Notifications | bell + `scheduled-ops` screen | `ops:run` "Reached" = 0 unexpectedly | after each cron |
| File uploads | error log `Rejected * upload` | legit files rejected by the new gates | on report |
| Performance | server + user reports | any page > 3s at pilot volume | weekly |
| Browser compat | user reports | Safari/mobile-specific breakage | on report |

**Quick daily health query** (run once each morning):
```sql
SELECT action, COUNT(*) FROM nato_audit_logs
WHERE created_at >= CURDATE() GROUP BY action ORDER BY 2 DESC;
```
`login_failed` climbing, or `payment_*` at zero on a school-day, are the two
earliest warning signs.

**Log hygiene:** CI4 rotates logs by date but never deletes them. Confirm a
cleanup cron (or logrotate) is running, or `writable/logs` grows unbounded.

---

## 2 · Bug triage framework

| Severity | Definition | First response | Fix target |
|---|---|---|---|
| **Critical** | Data loss · cross-tenant leak · auth bypass · payment/financial error · site down | **1 hour** | **24 h (hotfix)** |
| **High** | Core workflow broken, no workaround (can't enrol, can't mark attendance, can't invoice) | 4 h | within the week |
| **Medium** | Feature broken *with* a workaround; wrong-but-not-harmful data | 1 business day | next patch |
| **Low** | Cosmetic, copy, minor layout, single-browser polish | 3 business days | next patch or deferred |
| **Enhancement** | New capability or "it would be nice if…" | acknowledge in 3 days | product backlog (post-beta) |

**Triage rule:** anything touching **money, another tenant's data, or login** is
Critical until proven otherwise — never triaged down on first read.

**Known Critical escalation path:** on-call dev → Technical Lead → Release Manager.
A Critical pauses new pilot onboarding until resolved.

---

## 3 · Weekly review

**When:** end of each pilot week. **Who:** Release Manager, QA Lead, one dev,
Customer Success. **Duration:** 45 min. **Output:** a one-page status + Go/Hold
call for the next week.

Agenda:
1. **Open bugs** by severity — any Critical or aging High?
2. **Resolved** since last week — what shipped, what regressed
3. **Performance** — slowest reported page; any timeout
4. **Support requests** — volume, top themes
5. **User satisfaction** — pulse from feedback forms (§4)
6. **Deployment/ops** — cron ran, backups taken, logs clean
7. **Security incidents** — any `nato_security_events` entry, any `login_failed` spike
8. **Next-week Go/Hold** against the rollback criteria

---

## 4 · Feedback collection templates

Keep them short — long forms don't get filled in during a pilot.

**School Admin (weekly, 5 questions)**
```
1. Did anything block your work this week? (Y/N — describe)
2. Rate: enrolment · invoicing · attendance · reports  (1–5 each)
3. Anything wrong with your data? (wrong numbers, missing records)
4. Did families reach you about a problem? (what)
5. One thing that would help most next week.
```

**Teacher**
```
1. Could you mark attendance without trouble? (Y/N)
2. Did students/parents see the right information?
3. Mobile or desktop — and did the mobile screens work?
4. Anything confusing or missing.
```

**Parent / Student** (in-app or 3-question email)
```
1. Could you see fees / attendance / messages clearly? (Y/N)
2. Did a payment or action fail? (what happened)
3. Anything hard to find or understand.
```

**Affiliate**
```
1. Isolation check: did you only ever see YOUR students? (Y/N — critical)
2. Billing / studio hours / payments correct?
3. Anything a full school can do that you couldn't.
```

**Support request** → feeds triage (§2)
```
Role · School · Browser+device · URL · What you were doing ·
What you expected · What happened · Screenshot · Console errors (if any)
```

**Feature request** → backlog, NOT this phase
```
Role · The problem (not the solution) · How often · Current workaround
```

---

## 5 · Known-issues register (template + seeded)

| ID | Issue | Severity | Workaround | Owner | Target | Status |
|---|---|---|---|---|---|---|
| KI-01 | Brevo key exposed in repo | Critical | Rotate before pilot | DevOps | pre-beta | **Open** |
| KI-02 | Sensitive files in root (`final.zip` etc.) | Critical | Exclude from deploy | DevOps | pre-beta | **Open** |
| KI-03 | Not browser-verified since V1.2-003 | High | Run UAT §1 | QA | pre-beta | **Open** |
| KI-04 | High-volume listings unpaginated | Medium | Fine at beta scale | Dev | V1.3.011 | Deferred |
| KI-05 | Rental availability race (no row lock) | Medium | Low concurrency at beta | Dev | V1.3.011 | Deferred |
| KI-06 | Multi-word Help search returns nothing | Low | Search single keyword | Dev | V1.4 | Deferred |
| KI-07 | ~57 secondary screens no Help article | Low | Primary screens covered | Writer | V1.4 | Deferred |
| KI-08 | Rental due/overdue notifications not built | Low | Manual overdue list on dashboard | Dev | V1.4 | Deferred |
| KI-09 | FIFO rental allocation ignores size/colour | Low | Adjust unit manually | Dev | V1.4 | Deferred |
| KI-10 | Log rotation not automated | Low | Manual/cron cleanup | DevOps | pre-beta | Open |

New pilot findings append here with the same columns.

---

## 6 · Production launch exit criteria

Launch only when **all** are true:

```
STABILITY
[ ] Zero open Critical bugs
[ ] Zero unresolved security issues (KI-01, KI-02 closed)
[ ] No Critical or High bug open longer than its fix target
[ ] Two consecutive clean weekly reviews (no new Critical)

WORKFLOWS proven with real pilot data
[ ] Email delivery stable (password reset, invoice, reminder all arriving)
[ ] Payment workflow stable (record → verify → refund), no financial errors
[ ] Attendance stable, parents see correct data
[ ] Notifications delivering to all portals
[ ] Enrolment + invoicing end-to-end for every pilot school

ISOLATION & SECURITY
[ ] No cross-tenant data leak reported or found
[ ] Auth failures show no brute-force / bypass pattern
[ ] UAT permission matrix (P1–P12) re-confirmed on production

OPERATIONS
[ ] Backups running and a restore test succeeded
[ ] Cron jobs confirmed firing (non-zero "Reached")
[ ] Log rotation in place

FEEDBACK
[ ] Positive pilot feedback (no school wants to stop)
[ ] Support volume trending down, not up
```

---

## 7 · Release management

**Versioning (semver):** `MAJOR.MINOR.PATCH`
- **PATCH** (1.3.x) — bug fixes, no behaviour change → normal review
- **MINOR** (1.x) — backward-compatible additions → post-beta only
- **MAJOR** — breaking change → not in scope

**Hotfix (Critical only):**
```
1. Reproduce on staging  2. Minimal fix, one concern
3. Targeted test + smoke  4. Release Manager approval
5. Back up DB  6. Deploy  7. Verify in prod  8. Log in register
Target: within 24h of a confirmed Critical.
```

**Patch release (weekly cadence during beta):**
```
Batch Medium/Low fixes → staging → UAT smoke → approve → deploy in a
quiet window → smoke test → note in release log.
```

**Rollback:**
```
- Keep the previous release directory; swap the symlink/web root back
- CSRF breaking a workflow: re-comment 'csrf' in Filters.php (fast partial rollback)
- Data-affecting bug: restore from the pre-deploy DB backup
- RTO ~30 min from a good dump; RPO = last backup
```

**Production deploy approval checklist:**
```
[ ] All exit criteria (§6) met
[ ] Staging mirrors intended production
[ ] DB backup taken immediately before
[ ] Rollback path confirmed
[ ] Release Manager + Technical Lead sign-off
[ ] Deploy in a low-traffic window
[ ] Post-deploy smoke test green
```

---

## 8 · Operational recommendations

- **First 48 hours:** check the error log and `login_failed` count twice daily.
- **Don't onboard all pilot schools at once** — stagger by a few days so a
  systemic issue surfaces on school 1 before it hits school 3.
- **Nominate one contact per pilot school** — triage collapses without a single
  named reporter.
- **Keep a running deploy log** — every change, who approved, when, result.
- **Do not fix Low/Medium bugs ad-hoc mid-week** — batch them into the weekly
  patch, or you destabilise a running pilot.

---

## 9 · Closed Beta success metrics

| Metric | Target |
|---|---|
| Critical bugs in production | **0** |
| High bugs resolved within target | ≥ 90% |
| Email delivery success | ≥ 98% |
| Payment workflow error rate | **0 financial errors** |
| Cross-tenant isolation incidents | **0** |
| Pilot schools completing the full period | all |
| Weekly support volume | flat or falling |
| Pilot schools willing to continue to production | all |

---

## 10 · Go / No-Go for Production Launch

**GO** when §6 exit criteria are fully met — in short: no open Critical, security
items closed, all money/attendance/notification workflows proven on real pilot
data, isolation clean, backups tested, and every pilot school wants to keep going.

**NO-GO / extend the beta if any of:**
- An open Critical or a repeatedly-regressing High
- Any cross-tenant data leak, ever
- Any financial-calculation or payment-routing error
- Email or notification delivery unreliable
- A pilot school asks to stop
- Backups or restore not proven

**Decision owners:** Release Manager (chair), Technical Lead, QA Lead, Customer
Success — unanimous GO required. A single unresolved Critical is an automatic
NO-GO regardless of everything else.
