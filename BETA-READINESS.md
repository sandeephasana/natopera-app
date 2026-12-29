# NATOPERA — Closed Beta Readiness
**V1.3.009 · Release gate**

---

## 1 · Files reviewed
Config (App, Cookie, Filters, Security, Session, Logger, 7 files) · Routes ·
Commands (7 cron entries) · EmailService · upload paths · `.env` · existing
deployment docs. No application code was modified this phase.

## 2 · Deployment readiness — verified state

| Item | State |
|---|---|
| CSRF filter | ✅ enabled (`Filters.php $globals.before`) |
| DevQA backdoor | ✅ removed; 0 `qa/*` routes |
| `forceGlobalSecureRequests` | ✅ `false` default, env-driven — local HTTP works |
| `cookie.secure` | ✅ `false` default, env-driven |
| `cookie.samesite` | ✅ `'Lax'` |
| `cookie.httponly` | ✅ `true` |
| Logger threshold | ✅ env-aware (4 prod / 9 dev) — no debug logs in prod |
| `public/uploads/.htaccess` | ✅ present (blocks PHP execution) |
| `.env` gitignored | ✅ |
| Local `CI_ENVIRONMENT` | `development` — **must be `production` on server** |

## 3 · Production configuration issues — must set on server

The four security keys default to safe-for-local in code, so they are **silently
wrong** in production unless set in the server `.env`:

```ini
CI_ENVIRONMENT = production
app.forceGlobalSecureRequests = true
cookie.secure = true
cookie.samesite = 'Lax'
encryption.key = <generate: php spark key:generate>
app.baseURL = 'https://<domain>/'
database.default.hostname = localhost      # cPanel
```
All are documented in `.env.production.example`.

## 4 · Security verification

| Check | Result |
|---|---|
| CSRF | ✅ enabled + curl-verified (403 without token, 303 with) |
| XSS escaping | ✅ **0 unescaped text-field echoes** |
| Upload validation | ✅ MIME/ext gates added V1.3.005 (Products, Classes) |
| Tenant isolation | ✅ gate-then-trust `getDetail($id, $tenantId)` |
| Role permissions | ✅ per-controller allow-lists + `adminAuth` |
| Session security | ✅ httponly; secure via env |
| Debug toolbar / display_errors | ✅ off when `CI_ENVIRONMENT=production` |

## 🔴 CRITICAL — must clear before any deployment

**C1 · Live Brevo API key committed in `.env` (line 71).**
Exposed. **Rotate it now** in the Brevo dashboard; put the new key only in the
server `.env`, never in the repo.

**C2 · Sensitive files in the project root** — these must NOT reach the server:
```
final.zip        563 MB  ← CONFIRMED contains .env (with the live key), uploads, DB dump
application.sql  1.8 MB  ← full database dump
output.html 408K · routes_dump.txt 120K · out.html 0B
qa_crawler.php · test_crawler.php
```
`final.zip` is the real danger: deployment here is **zip extraction, not git**, so
`.gitignore` does not protect you. If that zip lands on the server and is
extracted, the live `.env` ships with it.

## 5 · Email & notifications

- Brevo wired via `EmailService`; **no-op until `BREVO_API_KEY` set** — so email
  fails safe, not loud. Verify with `php spark email:test` after rotating C1.
- In-app notifications (bell, centre, parent/student feeds) work without email.
- **Verify manually:** password reset, payment, registration, reminder emails
  actually arrive (Brevo sender `support@natopera.com` must be a verified sender).

## 6 · Cron — all commands exist, none are scheduled yet

```cron
*/15 * * * *  cd /path && php spark ops:run                 # fee reminders, digests
0    2 * * *  cd /path && php spark natopera:audit-cleanup  # prune old audit rows
0    3 1 * *  cd /path && php spark affiliate-billing:generate
0    4 * * 0  cd /path && php spark search:reindex
0    6 * * *  cd /path && php spark subscriptions:remind
```
⚠️ Do **not** cron `migrate:legacy` (one-off) or `email:test` (manual).
Scheduled ops are inert until these are installed — verify the `scheduled-ops`
screen shows non-zero "Reached" after the first `ops:run`.

## 7 · Backup & recovery

Documented in `BACKUP-RECOVERY.md`. Confirm before beta:
- **DB backup:** `mysqldump` nightly, retained 7+ days
- **Uploads backup:** `public/uploads/` is user data — back it up separately (572 MB)
- **Restore:** import the dump; **not** `spark migrate` (TECH-DEBT D1 — migration
  history is unreliable, deploy via dump)
- **Rollback:** re-comment `'csrf'` in Filters if CSRF breaks a workflow; keep the
  prior release directory to swap back
- **RTO estimate:** ~30 min from a good dump; **RPO = last nightly** (add more
  frequent dumps if that's too coarse for a pilot)

## 8 · Logging & monitoring

- App/PHP/DB errors → `writable/logs/log-YYYY-MM-DD.log`, threshold 4 in prod
- Security + auth events → `nato_audit_logs` and `nato_security_events`
- **Log rotation:** CI4 rotates by date but never deletes — add a logrotate rule
  or a cleanup cron, or `writable/logs` grows unbounded
- **Recommended for beta:** tail the error log daily; alert on any `CRITICAL`;
  watch for repeated 403s (would indicate a CSRF regression)

## 9 · Known issues — classified

| Issue | Class | Beta blocker? |
|---|---|---|
| Live Brevo key in repo (C1) | **Critical** | **YES — rotate** |
| Sensitive files in root (C2) | **Critical** | **YES — delete** |
| Production `.env` not set | **High** | YES — set on server |
| Nothing browser-verified since V1.2-003 | **High** | Run UAT §1 first |
| High-volume listings unpaginated | Medium | No (growth risk, not beta) |
| Rental availability race | Medium | No (low concurrency at beta) |
| Multi-word Help search returns nothing | Low | No |
| ~57 secondary screens undocumented | Low | No |
| Rental due/overdue notifications not built | Low | No |
| FIFO rental allocation ignores size | Low | No |
| Log rotation not automated | Low | Add cron |

**No Critical issue is a code defect** — both are deployment hygiene, entirely
in your control.

## 10 · Beta deployment checklist

```
PRE-DEPLOY
[ ] Rotate Brevo API key (C1)
[ ] Delete from deploy set: final.zip, application.sql, output.html,
    out.html, routes_dump.txt, qa_crawler.php, test_crawler.php
[ ] Fresh DB dump taken and verified restorable
[ ] Server .env set (all keys in §3) + new Brevo key
[ ] php spark key:generate → encryption.key

DEPLOY
[ ] Upload code (WITHOUT the sensitive files above)
[ ] Web root → public/
[ ] chmod -R 755 writable ; ensure writable by PHP user
[ ] Import DB dump (NOT spark migrate)
[ ] Install 5 cron entries (§6)
[ ] Clear cache: rm -rf writable/cache/*

VERIFY (smoke)
[ ] https:// loads, no cert warning, http:// redirects to https
[ ] Admin login works ; /qa/login-as/x → 404
[ ] Create school → create student → create invoice
[ ] Mark attendance ; notification appears in bell
[ ] Help (?) icon opens on Students/Classes/Dashboard
[ ] php spark email:test → email received
[ ] View source: no debug toolbar, no stack traces
[ ] Mobile: enrolment cards styled, semesters readable
```

## 11 · Pilot rollout plan

**Schools:** 2–3, ideally different shapes (one small solo studio, one multi-class
school, optionally one affiliate) so isolation and scale both get exercised.

**Size per school:** 30–80 students, 3–6 teachers, 5–12 classes — enough to be
real, small enough to correct data by hand if something goes wrong.

**Duration:** 3 weeks.

| Week | Focus | Checkpoint |
|---|---|---|
| 1 | Onboarding, enrolment, fees setup | Daily error-log check; confirm data isolation between schools |
| 2 | Attendance, payments, notifications, day-to-day use | Mid-pilot review; triage all reported bugs |
| 3 | Reports, rentals, mobile use, edge cases | Go/No-Go for wider rollout |

**Bug workflow:** pilot admins report via the UAT defect template →
Critical/High/Medium/Low → Critical fixed within 24h, High within the week,
Medium/Low logged for V1.3.010.

**Rollback criteria — pull the pilot if any of:**
- Cross-tenant data leak (one school sees another's data)
- Payment recorded against the wrong account, or a financial calculation error
- Auth bypass or a data-loss bug
- CSRF breaking a core workflow with no quick fix

## 12 · Release notes (summary)

**NATOPERA v1.3 — Closed Beta.** Multi-tenant school ERP: academics, students,
parents, teachers, attendance (incl. QR), finance (invoices/payments/refunds),
products with rental lifecycle + per-unit asset tracking, events, notifications,
in-app Help Center (144 articles), and role-isolated portals for six roles.

**Hardening this release:** CSRF enabled globally, auth backdoor removed,
upload validation, per-role + tenant isolation, env-driven HTTPS/secure cookies.

**Known limitations (see §9):** high-volume listings not yet paginated; ~57
secondary screens lack contextual help; multi-word Help search; some rental
reminders not built. None affect beta-scale use.

## 13 · Remaining blockers
Only the two Critical deployment-hygiene items (C1 key rotation, C2 file removal)
plus setting the production `.env`. **Zero code blockers.**

## 14 · Closed Beta Readiness Score: **8 / 10**

Application quality is beta-ready: security gates verified, XSS clean, tenant
isolation sound, config correct. The two points held back are (a) the deployment
hygiene items above, still open, and (b) **nothing has been browser-verified since
V1.2-003** — three bugs in that window were invisible to static analysis.

## 15 · Go / No-Go

**GO for Closed Beta — conditional on, in order:**
1. Rotate the Brevo key (C1)
2. Remove the sensitive files from the deploy set (C2)
3. Set the production `.env` (§3)
4. Complete **UAT Plan §1 (Critical Path)** on staging — especially CSRF/AJAX,
   the enrolment screen, and Help icons

Do 1–3 (mechanical, ~1 hour) and 4 (half a day) and you have a confident GO. The
codebase is ready; the gate is deployment discipline and one browser pass.
