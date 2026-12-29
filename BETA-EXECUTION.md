# NATOPERA — Closed Beta Execution
**V1.3.013 · Pilot run plan**

> Execution + monitoring only. No features, no redesign, no schema, no refactor.
> Only production-quality bug fixes during the pilot.

---

## 0 · Deployment blockers — verified state (must clear before day 0)

| | Item | State |
|---|---|---|
| ✅ | CSRF enabled | verified |
| ✅ | DevQA auth backdoor removed | verified |
| ✅ | Tenant-isolation helper (`scope_owns`) in place | verified |
| 🔴 | **`final.zip` (563 MB) in project root — contains `.env` with the live Brevo key, uploads, DB dump** | **OPEN** |
| 🔴 | **Live Brevo API key committed in `.env`** | **OPEN — rotate + remove** |
| 🟠 | `application.sql`, `output.html`, `out.html`, `routes_dump.txt`, `qa_crawler.php`, `test_crawler.php` in root | exclude from deploy |
| 🟠 | `VERSION` file still reads `1.0.0` (stale) | bump to beta tag |

**These two red items are the only things between here and a clean beta.** Neither
is a code defect — both are deployment hygiene, entirely in your control, and both
have been open since V1.3.009.

---

## 1 · Closed Beta execution plan (overview)

```
Day 0      Clear blockers · deploy · smoke test · tag v1.0.0-beta.1
Day 1–2    Onboard pilot school #1 only · watch closely
Day 3–5    Onboard #2 (and #3) once #1 is stable
Week 1 end Review → Go/Hold for week 2
Week 2     Daily use across all pilots · triage
Week 2 end Review
Week 3     Reports, rentals, edge cases, mobile
Week 3 end Production readiness decision (§6)
```

Stagger onboarding deliberately — a systemic issue should surface on school #1
before it reaches #3.

---

## 2 · Deployment checklist

```
PRE-DEPLOY (blockers)
[ ] Rotate Brevo API key in the Brevo dashboard
[ ] Remove from the deploy set: final.zip, application.sql, output.html,
    out.html, routes_dump.txt, qa_crawler.php, test_crawler.php, .env-localhost
[ ] Fresh DB dump taken and confirmed restorable
[ ] Server .env written (never from final.zip):
      CI_ENVIRONMENT = production
      app.baseURL = 'https://<domain>/'
      app.forceGlobalSecureRequests = true
      cookie.secure = true
      cookie.samesite = 'Lax'
      database.default.hostname = localhost
      BREVO_API_KEY = <new rotated key>
      encryption.key = <php spark key:generate>

INFRASTRUCTURE
[ ] Web root points at public/
[ ] SSL cert valid; https:// loads, http:// redirects
[ ] chmod -R 755 writable ; writable by PHP user
[ ] public/uploads/.htaccess present (blocks PHP execution)
[ ] Import DB dump (NOT spark migrate — TECH-DEBT D1)
[ ] rm -rf writable/cache/*

CRON (all commands exist; none scheduled yet)
[ ] */15 * * * *  php spark ops:run
[ ] 0  2 * * *    php spark natopera:audit-cleanup
[ ] 0  3 1 * *    php spark affiliate-billing:generate
[ ] 0  4 * * 0    php spark search:reindex
[ ] 0  6 * * *    php spark subscriptions:remind
[ ] logrotate (or cron) for writable/logs — CI4 rotates by date, never deletes
    NOTE: no queue workers — the app has no queue; ops:run is cron-driven

RELEASE
[ ] Bump VERSION → 1.0.0-beta.1 ; git tag v1.0.0-beta.1

SMOKE TEST (post-deploy)
[ ] Admin login ; /qa/login-as/x → 404
[ ] Create school → student → invoice
[ ] Mark attendance ; notification appears in bell
[ ] Help (?) opens correct article on Students/Classes/Dashboard
[ ] php spark email:test → email received (verifies rotated key + sender)
[ ] View source: no debug toolbar, no stack trace
[ ] Mobile 390px: enrolment cards STYLED, semesters readable
[ ] CROSS-TENANT: as school A, edit school B's rental-schedule id in URL → blocked
```

---

## 3 · Pilot school onboarding guide

**Selection criteria** — pick schools that will actually exercise the platform:
- One small solo studio (30–50 students) — tests the simple path
- One multi-class school (60–80 students, 4–6 teachers) — tests scale + roles
- Optionally one with an affiliate — tests isolation (the highest-risk area)
- All three: an engaged admin willing to report issues, and tolerance for a beta

**Pilot agreement (one page):** beta software, expect issues; data is real but
backed up; a named contact per school; 3-week commitment; feedback expected weekly;
NATOPERA fixes Critical within 24h.

**Administrator training (~90 min):** school setup wizard → locations → academic
year/semester → classes + teachers → fees + payment details → enrol students →
invoices → the Help (?) icon on every screen. Emphasise: **archive, don't delete.**

**Teacher training (~30 min):** login → my classes → mark attendance → student
notes → messages. Mostly self-service via Help.

**Student/parent onboarding:** registration link (permanent URL) → claim parent
account by email → dashboard tour. Parent comms template: what the portal shows,
how to pay, who to contact.

**Support contacts:** one named support person per pilot, reachable by the channel
the school prefers, with the issue template (§5) to hand.

**Success expectations set with each school:** by week 3 they can enrol, invoice,
take attendance and communicate without calling support for routine tasks.

---

## 4 · Live monitoring checklist (daily, first week 2×/day)

| Area | Check | Source |
|---|---|---|
| Authentication | `login_failed` not spiking from one IP/account | `nato_audit_logs` |
| **Tenant isolation** | any cross-tenant access reported | school reports + `nato_security_events` |
| Payments | `payment_recorded`/`payment_submitted` sane; no refund error | `nato_audit_logs` |
| Attendance | registers saving; parents see correct data | reports |
| Enrolment | students land in classes; invoices raise | reports |
| Notifications | bell + parent/student feeds delivering | app |
| Email | Brevo bounces/rejections | Brevo dashboard |
| Reports | export completes; figures reconcile | reports |
| Products / Rentals | issue→return→deposit correct; no stuck reservations | app |
| Events | publish visible to families | app |
| Performance | any page > 3s | user reports |
| Browser | Safari/mobile-specific breakage | user reports |
| **CSRF** | cluster of 403 on POST | access log |

**Daily one-liner:**
```sql
SELECT action, COUNT(*) FROM nato_audit_logs
WHERE created_at >= CURDATE() GROUP BY action ORDER BY 2 DESC;
```

---

## 5 · Issue tracking template

```
ID:            BETA-###
Reported:      date · school · role · reporter
Severity:      Critical / High / Medium / Low / Enhancement
Area:          auth / payment / attendance / enrolment / rental / notif / UI / …
Browser:       name + version + viewport
URL / Steps:   1. 2. 3.
Expected:
Actual:
Console errors:
─────────────────────────────
Root cause:
Impact:        how many users / schools affected
Minimal fix:   (reuse existing controller/service — no refactor)
Regression risk: Low / Med / High + why
Files changed:
Status:        Open → In progress → Fixed → Verified → Closed
```

**Severity → response** (from BETA-OPERATIONS §2): Critical 1h/24h · High 4h/week ·
Medium 1d/next patch · Low 3d/deferred · Enhancement → post-beta backlog.
**Rule:** anything touching money, another tenant's data, or login is Critical
until proven otherwise.

---

## 6 · Weekly beta report template

```
NATOPERA Closed Beta — Week N
─────────────────────────────
Pilot status:        On track / At risk / Blocked
Active schools:      N of 3
Users active:        admins / teachers / parents / students
Support requests:    N (top 3 themes)
Bugs — Critical:     open / resolved this week
Bugs — High:         open / resolved
Bugs — Med/Low:      open / resolved
Performance:         slowest reported page; any timeout
Security:            any nato_security_events; login_failed pattern
User feedback:       pulse (1–5) + one representative quote per role
Overall stability:   Stable / Improving / Degrading
Deployment/ops:      cron ran? backups taken? logs clean?
─────────────────────────────
Recommendation:      Continue / Hold onboarding / Rollback
Evidence:            (2–3 bullets backing the call)
```

---

## 7 · Production readiness checklist (end of pilot)

```
STABILITY
[ ] Zero open Critical bugs
[ ] No cross-tenant isolation incident, ever
[ ] No payment/financial error
[ ] Two consecutive clean weekly reviews (no new Critical)

WORKFLOWS proven on real pilot data
[ ] Enrolment + invoicing end-to-end for every school
[ ] Payment record → verify → refund
[ ] Attendance stable, parents see correct data
[ ] Notifications delivering to all portals
[ ] Email delivery stable (reset, invoice, reminder arriving)

SECURITY
[ ] UAT permission matrix P1–P12 re-confirmed on production
[ ] No auth-bypass / brute-force pattern in login_failed

OPERATIONS
[ ] Backups running; a restore test succeeded
[ ] Cron confirmed firing (non-zero "Reached")
[ ] Log rotation active

FEEDBACK
[ ] Every pilot school wants to continue to production
[ ] Support volume flat or falling
```

---

## 8 · Risk register

| ID | Risk | Likelihood | Impact | Mitigation | Owner |
|---|---|---|---|---|---|
| R-01 | `final.zip` / live key deployed | Med | **Critical** (secret leak) | Blocker checklist §2; deploy an explicit file list, not the folder | DevOps |
| R-02 | Untested-in-browser paths break under real use | **High** | High | UAT §1 on staging first; stagger onboarding; watch console | QA |
| R-03 | Cross-tenant IDOR missed elsewhere | Low | **Critical** | 81 id-methods swept (V1.3.012); isolation is top monitor | Security |
| R-04 | Email/notification unreliable | Med | High | `email:test` day 0; monitor Brevo daily week 1 | DevOps |
| R-05 | Cron not firing → no reminders/digests | Med | Med | Verify "Reached" > 0 after first `ops:run` | DevOps |
| R-06 | High-volume listing slow (unpaginated) | Low at beta | Med | Beta volumes are small; defer pagination to V1.3.x | Dev |
| R-07 | Log dir grows unbounded | Med | Low | logrotate/cron in §2 | DevOps |
| R-08 | Payment gateway misconfig at a school | Med | High | Test one small real payment per school before go-live | DevOps |

---

## 9 · Final Go / Hold / No-Go

**HOLD — pending two mechanical actions, then GO.**

The platform is engineering-ready: CSRF enforced, auth backdoor gone, tenant
isolation swept across all 81 id-methods and fixed via a shared rule, XSS clean,
config correct. **No code blocker remains.**

The HOLD is entirely on the two open deployment-hygiene items (R-01) plus the
outstanding browser pass (R-02):

1. **Rotate the Brevo key** (~10 min)
2. **Remove the sensitive files from the deploy set** (~5 min)
3. **Set the production `.env`** (~15 min)
4. **Run UAT §1 Critical Path on staging** (~half a day)

Complete 1–4 → **GO for Closed Beta.** Do not start the pilot with the red items
open; a leaked `.env` on day 0 ends the beta before it begins.

---

## 10 · Suggested version tag

```
v1.0.0-beta.1
```
First public (pilot) build. Bump `VERSION` (currently the stale `1.0.0`) to match,
and tag the release commit. Subsequent beta fixes: `-beta.2`, `-beta.3`. On
production sign-off (§7): `v1.0.0`.
```
```
