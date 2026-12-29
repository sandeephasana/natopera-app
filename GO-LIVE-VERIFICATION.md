# NATOPERA — Go-Live Verification
**V1.0.3 · Final pre-launch verification**

> Discipline for this report: every line is **Verified** (real evidence),
> **Not Verified** (no access — stated, never assumed), or a **Finding** (a real
> defect). No conclusion is inferred from absence.

**Access reality:** I run on the local developer machine. I cannot reach the
production server, so all Section-1 infrastructure items and all live-runtime
items in Section 4 are **Not Verified** — they require someone on the host.

---

## 🔴 Finding this phase — committed secret (FIXED)

`.env.production.example` line 49 contained a real database password
(`N@t09@…`) — a committed credential in a file that ships in the repo. The other
secrets in that template (`encryption.key`, `BREVO_API_KEY`, PayPal) were
correctly blank; this one was not.

- **Fixed:** value blanked, guidance comment added; template re-verified — **all
  sensitive keys now blank placeholders**.
- **Action required:** if `N@t09@…` is the live DB password, **rotate it** — it
  was committed and must be treated as exposed. (Not found elsewhere in tracked
  files.)

---

## Section 1 — Server / Infrastructure

| Item | Status |
|---|---|
| PHP version | **Not Verified (prod)** · local ref: 8.4.8 |
| Required extensions (intl, mbstring, mysqli, curl, gd, json, openssl, fileinfo) | **Not Verified (prod)** · all present locally |
| MySQL version | **Not Verified (prod)** · local ref: MariaDB 10.4.21 |
| Apache/Nginx config · SSL cert · HTTPS redirect | **Not Verified** — no host access |
| Writable permissions · storage · session storage | **Not Verified** — set `chmod 755 writable` on host |
| Cache config · timezone · disk · memory · upload limits | **Not Verified** — host-side |
| Cron configuration | **Not Verified** — 5 commands exist (§4); scheduling is host-side |

**Requirement to hand to the host admin:** PHP 8.1+ with the 8 extensions above;
MySQL 8 / MariaDB 10.4+; web root → `public/`; valid SSL; `writable/` writable by
the PHP user.

## Section 2 — Application Configuration

| Item | Status |
|---|---|
| CSRF enabled | ✅ **Verified** — filter active; live-verified 403 without token |
| `forceGlobalSecureRequests` code default | ✅ **Verified** — `false` (env-driven), correct |
| `cookie.secure` code default | ✅ **Verified** — `false` (env-driven) |
| `cookie.samesite` | ✅ **Verified** — `'Lax'`; `httponly` `true` |
| Logger threshold | ✅ **Verified** — env-aware (4 prod / 9 dev) — no debug output in prod |
| Error pages | ✅ **Verified** — `error_404.php`, `production.php` present |
| `.env.production.example` completeness | ✅ **Verified** — all security keys documented |
| `CI_ENVIRONMENT=production` on server | **Not Verified** — must be set in server `.env` |
| APP_DEBUG / base URL / email / secrets on server | **Not Verified** — server `.env` |
| Queue configuration | ✅ **Verified** — N/A; no queue (cron-driven `ops:run`) |

## Section 3 — Security Verification

| Item | Status |
|---|---|
| Tenant isolation | ✅ **Verified** — swept across 81 id-methods; 3 IDOR fixed via `scope_owns()` |
| CSRF | ✅ **Verified** — enforced + live 403 |
| XSS protection | ✅ **Verified** — 0 unescaped text-field echoes |
| Upload validation | ✅ **Verified** — extension allow-lists (products, class materials) |
| Security headers | ✅ **Verified** — `secureheaders` filter applied globally |
| Error pages (no stack traces in prod) | ✅ **Verified (code)** — env-gated; confirm on host |
| Auth backdoor removed | ✅ **Verified** — DevQA gone, 0 `qa/*` routes |
| Secret management | 🟠 **Finding fixed** (above) + Brevo key still un-rotated |
| File permissions on host | **Not Verified** — host-side |

## Section 4 — Operational Verification

Surfaces **exist** (verified in code); **runtime on production Not Verified**:

| Item | Exists? | Runs on prod? |
|---|---|---|
| Cron commands (ops:run, remind, billing, reindex, cleanup) | ✅ all 5 | **Not Verified** |
| Password reset flow | ✅ routes present | **Not Verified** |
| Email sending | ✅ EmailService (no-op until key set) | **Not Verified** — needs `email:test` on host |
| Notifications | ✅ | **Not Verified** |
| Invoice generation / payment recording | ✅ | **Not Verified** |
| Product assignment / reports / PDF (browser-print) | ✅ | **Not Verified** |

**None of Section 4 can be marked pass without running on the live host.**

## Section 5 — Deployment Package Review

| Check | Status |
|---|---|
| No SQL dumps in tree | ✅ **Verified** — `application.sql` gone |
| No zips (`final.zip` etc.) | ✅ **Verified** — gone |
| No test/QA scripts | ✅ **Verified** — `qa_*`, `test_*` removed |
| No temp files | ✅ **Verified** — `output.html`, `routes_dump.txt` etc. removed |
| No secrets committed | ✅ **Verified after fix** — template password blanked |
| Local `.env` (has live Brevo key) excluded | ⚠️ gitignored; **must not be in the deploy set** (build with an explicit include list) |

**Deploy only:** `app/ public/ vendor/ writable/ composer.json composer.lock` +
production `.env` (host-created). Exclude everything else.

## Section 6 — Go-Live Checklist

```
INFRASTRUCTURE (host admin)
[ ] PHP 8.1+ with intl,mbstring,mysqli,curl,gd,json,openssl,fileinfo
[ ] MySQL 8 / MariaDB 10.4+ ; web root → public/
[ ] Valid SSL ; http→https redirect ; chmod 755 writable (PHP-user writable)
APPLICATION
[ ] Server .env: CI_ENVIRONMENT=production, app.baseURL=https://…,
    forceGlobalSecureRequests=true, cookie.secure=true, cookie.samesite='Lax'
[ ] encryption.key generated (php spark key:generate)
SECURITY
[ ] ROTATE the committed DB password (N@t09@…) if it was ever the real one
[ ] ROTATE the Brevo key ; put new key only in server .env
[ ] View source on a live page: no debug toolbar, no stack trace
DATABASE
[ ] Import DB dump (NOT spark migrate — TECH-DEBT D1)
EMAIL
[ ] php spark email:test → received (proves key + verified sender)
MONITORING
[ ] Error log tailing ; login_failed watch ; 403-cluster watch
BACKUP / RECOVERY
[ ] Nightly mysqldump + uploads/ backup ; restore test done
CRON
[ ] 5 jobs installed ; ops:run "Reached" > 0 after first run ; logrotate
SUPPORT / ROLLBACK
[ ] Support contact + escalation matrix live (§7)
[ ] Previous release dir kept for swap-back
```

## Section 7 — Post Go-Live Plan

**Day 1**
```
[ ] Smoke: login all roles · create school→student→invoice · mark attendance
[ ] Cross-tenant probe: as school A edit school B's id in URL → blocked
[ ] Help (?) opens correct article ; mobile enrolment cards styled
[ ] email:test received ; check error log twice (AM/PM)
[ ] Confirm no 403 on any AJAX action (CSRF shim working in-browser)
```

**Week 1 monitoring** — daily: error log, `login_failed` spike, payment_* activity,
Brevo bounces, cron "Reached", any `nato_security_events`. Escalate any Critical
within 1h.

**Incident response:** detect → assess severity → Critical pauses onboarding →
hotfix flow below → verify → log.

**Hotfix process:** reproduce on staging → minimal fix, one concern → targeted
test → Release Manager approval → back up DB → deploy → verify → note.

**Rollback:**
```
- CSRF breaks an AJAX path → re-comment 'csrf' in Filters.php (partial, fast)
- Data-affecting bug → restore pre-deploy DB dump ; swap to previous release dir
- RTO ~30 min from a good dump ; RPO = last backup
```

**Support escalation matrix:** L1 school contact → L2 support engineer →
L3 on-call dev → Release Manager (Critical). Security incident → Security Engineer
immediately, in parallel.

---

## 9 · Production Readiness Score

**Code readiness: 9/10** — security verified, config correct, package clean,
one committed-secret finding fixed this phase.

**Deployment readiness: Not Verifiable from here** — Sections 1 and live Section 4
require host access I do not have.

## 10 · FINAL GO / HOLD / NO-GO

# HOLD — go-live not verifiable from this position.

**Not a No-Go** (no code defect blocks launch; the one finding was fixed).
**Not a GO** (the majority of go-live verification — infrastructure, HTTPS, live
email/payments/cron — is **Not Verified** because there is no reachable production
host, and per this phase's own rule I will not mark unverified items as passed).

**What is genuinely GO-ready (verified):** application security, configuration
defaults, deployment-package cleanliness, secret hygiene (after the fix).

**What must happen on the host before go-live — none of it verifiable from here:**
1. Rotate the committed DB password **and** the Brevo key
2. Set + confirm the production `.env`; confirm HTTPS actually serves the app
3. Run the Section 6 checklist on the host
4. Complete the Day-1 smoke + the outstanding **browser verification** (UAT §1)

Complete those with real evidence and this becomes a defensible GO. Until a person
verifies the live host, the honest status is **HOLD: application-ready,
infrastructure-unverified.**
