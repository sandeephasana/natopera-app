# NATOPERA — Production Deployment & Go-Live Execution
**V1.0.4 · Production runbook + live verification**

> Rule for this phase: every item is **Verified** (live evidence), **Failed**
> (live evidence of a defect), or **Not Verified** (no evidence — stated, never
> assumed). Nothing is inferred from source code. Nothing is assumed configured.

---

## 0 · Live probe performed this phase (real evidence)

I probed the candidate production hosts from this machine. Findings:

| Host | HTTP | What it actually serves | Evidence |
|---|---|---|---|
| `beta.echoesofindia.com` | **403** | Blocked / not serving the app | same broken state as last seen |
| `echoesofindia.com` | 200 | **A different website** — "Echoes of India — Preserving Heritage", behind Sucuri | `<title>` + `server: Sucuri/Cloudproxy` |
| `natopera.com` | 200 | **Static placeholder page — NOT the deployed CI4 app** | see below |

**Why `natopera.com` is a placeholder, not the app (verified):**
- `/`, `/login`, `/school`, `/index.php/login` **all return the identical 73,529-byte body.** A routed CI4 app returns different content per route; a single static landing page returns the same bytes for every path. It returns the same page.
- Body contains `Placeholder` / `placeholder` markers and a single generic login form; **no CI4 fingerprints** (`ci_session`, `csrf_test_name`, `/assets/` app bundle) were present.
- `x-powered-by: PHP/7.4.33`, `server: Apache`.

**Two hard facts from this probe:**
1. **The NATOPERA application is not deployed to any reachable production host.** The one NATOPERA-branded domain serves a placeholder.
2. **`natopera.com` runs PHP 7.4.33.** This codebase requires **PHP 8.1+** (composer + CI4 4.6.4). If the app were deployed there as-is, it would be a **FAILED** infrastructure check. → **Section 1 PHP = Failed on that host.**

This is the single most important result of the phase: **there is no correctly-deployed production instance to verify.** Everything that depends on a live deployment is therefore **Not Verified**, and the one thing that *is* observable (the host's PHP version) **Fails** the requirement.

---

## Deliverable 1 · Production Deployment Checklist

```
PRE-DEPLOY
[ ] Provision host: PHP 8.1+ (NOT 7.4 — the current natopera.com host FAILS this),
    extensions: intl mbstring mysqli curl gd json openssl fileinfo
[ ] MySQL 8 / MariaDB 10.4+ ; database + app user created
[ ] Composer available ; run: composer install --no-dev --optimize-autoloader
[ ] Web root → public/ ; valid SSL ; http→https redirect
[ ] chmod -R 755 writable ; owned/writable by the PHP user
[ ] public/uploads/.htaccess present (blocks PHP execution in uploads)

SECRETS (all currently blank in .env.production.example — set on host only)
[ ] ROTATE the DB password that was once committed (N@t09@…) — treat as exposed
[ ] ROTATE the Brevo key ; new key ONLY in server .env
[ ] php spark key:generate → encryption.key
[ ] PayPal live client id + secret (per-tenant gateways collect separately)

SERVER .env
[ ] CI_ENVIRONMENT = production
[ ] app.baseURL = 'https://<real-domain>/'
[ ] app.forceGlobalSecureRequests = true
[ ] cookie.secure = true ; cookie.samesite = 'Lax'
[ ] database.default.* set ; BREVO_API_KEY set

DATABASE
[ ] Import the DB dump (NOT spark migrate — TECH-DEBT D1) ; confirm table count

RELEASE
[ ] git init on host, commit, tag v1.0.0-beta.1 (tree here is NOT a git repo)
[ ] rm -rf writable/cache/*

CRON (all 5 commands exist in code; none scheduled anywhere yet)
[ ] */15 * * * *  php spark ops:run
[ ] 0 2 * * *     php spark natopera:audit-cleanup
[ ] 30 2 * * *    php spark affiliate-billing:generate   (daily; catch-up + idempotent)
[ ] 0 4 * * 0     php spark search:reindex
[ ] 0 6 * * *     php spark subscriptions:remind
[ ] logrotate for writable/logs

POST-DEPLOY GATE (must pass before onboarding)
[ ] Section 4 smoke test all green ; email:test received ; cross-tenant probe blocked
```

## Deliverable 2 · Infrastructure Verification Report

| Item | Status | Evidence |
|---|---|---|
| PHP version (prod) | **FAILED** on `natopera.com` (7.4.33); **Not Verified** on a correct host | live `x-powered-by` header |
| PHP extensions (prod) | **Not Verified** | no host shell access |
| MySQL version (prod) | **Not Verified** | — |
| Composer (prod) | **Not Verified** | — |
| SSL certificate | **Partial** — TLS terminates on the reachable hosts (HTTPS 200/403), but not for the *app* | curl over https succeeded |
| HTTPS redirect | **Not Verified** for the app | no app deployed |
| Disk / Memory / CPU | **Not Verified** | host-side |
| Cron service | **Not Verified** | host-side; 0 jobs known-scheduled |
| Permissions / writable folders | **Not Verified** | host-side |
| Timezone | **Not Verified** | host-side (set to a US tz per project locale) |
| Local reference (NOT production) | PHP 8.4.8, MariaDB 10.4.21, all 8 extensions present | this dev machine |

**Conclusion: infrastructure is Not Verified, and the only production-PHP evidence available Fails.**

## Deliverable 3 · Functional Smoke Test Report

Every row requires a browser against a live deployment. There is no live deployment.

| Test | Status |
|---|---|
| Login / Logout / Dashboard | **Not Verified** — no app deployed |
| Student CRUD / Teacher CRUD | **Not Verified** |
| Attendance / Enrollment | **Not Verified** |
| Invoices / Payments | **Not Verified** |
| Notifications / Reports | **Not Verified** |
| Products / Events / Rental workflow | **Not Verified** |
| Email delivery | **Not Verified** — Brevo key un-rotated; `email:test` never run on a host |

**No smoke test can be marked pass. Zero rows are Verified.** Script to run once
deployed: `UAT-PLAN.md §1` (Critical Path) + `BETA-EXECUTION.md §2` smoke block.

## Deliverable 4 · Operations Verification Report

| Item | Status |
|---|---|
| Cron jobs executing | **Not Verified** — none confirmed scheduled on any host |
| Scheduled reminders (`subscriptions:remind`, `ops:run`) | **Not Verified** |
| Backups | **Not Verified** — no evidence a backup has ever been taken on prod |
| Restore procedure | **Not Verified** — never tested against a live dump |
| Log rotation | **Not Verified** — still manual (BL-03) |
| Monitoring | **Not Verified** — no host monitoring in place |
| Error logs (prod) | **Not Verified** — no prod log stream exists |
| Email queue | **Verified N/A** — no queue; email is synchronous via Brevo |

## Deliverable 5 · Security Verification Report

Code-level items were verified in prior phases and re-confirmed present; **runtime
security on production is Not Verified because production is not deployed.**

| Item | Code (verified) | Live prod |
|---|---|---|
| CSRF | ✅ enforced (local 403 without token) | **Not Verified** |
| HTTPS redirect | ✅ env-driven (`forceGlobalSecureRequests`) | **Not Verified** |
| Secure cookies | ✅ env-driven | **Not Verified** |
| XSS protection | ✅ no unescaped text output | **Not Verified** |
| Tenant isolation | ✅ 81 id-methods swept; 3 IDOR fixed via `scope_owns()` | **Not Verified** on live data |
| Authentication / Authorization | ✅ role filters + RBAC | **Not Verified** |
| Upload protection | ✅ extension allow-lists | **Not Verified** (needs `.htaccess` on host) |
| Security headers | ✅ `secureheaders` filter global | **Not Verified** on the wire |
| **Secret rotation completed** | 🔴 **NO** — Brevo key + once-committed DB password **not confirmed rotated** | **Failed / Not Verified** |
| Template secret hygiene | ✅ **Verified now** — all keys blank in `.env.production.example`, VERSION `1.0.0-beta.1`, no artifacts in tree | — |

**Secret rotation is the one security item that is actively open, not just
unverified — and it must be completed before any go-live.**

## Deliverable 6 · Day-1 Support Plan

```
TIMELINE (once a CORRECT host exists)
T-1d   Provision PHP 8.1+ host ; import DB ; set .env ; rotate both secrets
T-0    Deploy ; run Section 4 smoke ; email:test ; cross-tenant probe
T+0..4h  Watch error log continuously ; onboard NOBODY until smoke all-green
T+1d   Onboard pilot school #1 only (stagger — BETA-EXECUTION §1)

ROLLBACK CHECKPOINT: pre-deploy DB dump + previous release dir kept for swap-back
COMMUNICATION: named contact per pilot school ; status channel ; issue template (BETA-EXECUTION §5)
SUPPORT CONTACTS: L1 school contact → L2 support → L3 on-call dev → Release Manager (Critical)
                  Security incident → Security Engineer in parallel, immediately
MONITORING CHECKLIST (2×/day week 1):
  - error log ; login_failed spikes ; CSRF 403 clusters ; cross-tenant reports
  - payment_* activity ; cron "Reached" > 0 ; Brevo bounces ; any nato_security_events
  Daily: SELECT action,COUNT(*) FROM nato_audit_logs WHERE created_at>=CURDATE() GROUP BY action;
```

## Deliverable 7 · Rollback Readiness

| Failure | Action | RTO/RPO |
|---|---|---|
| CSRF breaks an AJAX path | re-comment `'csrf'` in Filters.php (fast partial) | minutes |
| Data-affecting bug | restore pre-deploy DB dump ; swap to previous release dir | RTO ~30 min from a good dump |
| Bad deploy wholesale | point web root back at previous release dir | minutes |
| Wrong PHP (e.g. 7.4 host) | do **not** deploy there; app will fatal on 8.1+ syntax | prevent, don't recover |

**Precondition (Not Verified):** a restorable pre-deploy DB dump must exist and a
restore must have been tested once. No evidence this has occurred.

## Deliverable 8 · Production Risk Register

| ID | Risk | Likelihood | Impact | Evidence / Mitigation |
|---|---|---|---|---|
| PR-01 | **No production instance deployed** | **Certain (now)** | **Blocking** | live probe: only a placeholder exists |
| PR-02 | **Candidate host runs PHP 7.4.33** (app needs 8.1+) | Observed | **Critical** | live header; provision 8.1+ before deploy |
| PR-03 | Secrets not rotated (Brevo + once-committed DB pw) | High | **Critical** | rotate both before go-live |
| PR-04 | Untested-in-browser paths break under real use | High | High | run UAT §1 on staging first |
| PR-05 | Cron not firing → no reminders | Med | Med | verify "Reached" > 0 after first `ops:run` |
| PR-06 | No tested backup/restore | Med | **Critical** | take + restore-test a dump before onboarding |
| PR-07 | Payment gateway misconfig per school | Med | High | one small real payment per school pre-go-live |
| PR-08 | Cross-tenant IDOR elsewhere | Low | **Critical** | 81 methods swept; keep isolation top monitor |

## Deliverable 9 · Final GO / HOLD / NO-GO

# NO-GO for go-live — and HOLD on the deployment itself.

Not because the application is broken — it is engineering-ready and verified at the
code level across every prior phase. **NO-GO because the live evidence this phase
requires does not exist, and the evidence that does exist is negative:**

**Evidence**
- No NATOPERA application is deployed to any reachable production host (live probe).
- The one NATOPERA-branded domain, `natopera.com`, serves a **static placeholder**
  (identical 73 KB body for every route) on **PHP 7.4.33** — incompatible with the
  8.1+ the code requires. `echoesofindia.com` is a different site; `beta.` is 403.
- Therefore **0 of 15 smoke tests, 0 of 8 operations checks, and all live security
  checks are Not Verified.** Secret rotation is confirmed **not done.**

**Risk**
- Declaring GO now would certify a deployment that has not happened. Onboarding a
  pilot against a non-existent or PHP-7.4 instance guarantees failure.

**Recommended action (the real path to GO)**
1. Provision a **PHP 8.1+** host (do not use the current 7.4.33 host as-is).
2. **Rotate** the Brevo key and the once-committed DB password.
3. Deploy per Deliverable 1; set and confirm the production `.env`.
4. Import the DB dump; take and **restore-test** a backup.
5. Run Deliverable 3 (smoke) + cross-tenant probe **in a browser** — all green.
6. Run `email:test`; confirm cron "Reached" > 0.
7. Re-run this verification **with live evidence** → then GO.

**What IS verified and ready (real):** application security, config defaults,
clean deployment package, blank-secret template, correct version tag. The blocker
is entirely deployment/infrastructure, and it is currently **unmet**, not merely
unproven.

## Deliverable 10 · Version Tag Recommendation

```
Keep:  v1.0.0-beta.1   (VERSION already reads 1.0.0-beta.1 — verified)
Do NOT promote to v1.0.0 until a real deployment passes Deliverables 3–7 with
live evidence and a pilot completes BETA-EXECUTION §7.
Tag on the host: git init && commit && git tag -a v1.0.0-beta.1
(this working tree is not a git repository — verified).
```

---

### Bottom line
Application: **GO-ready.** Deployment: **not executed** — the presumed production
domain is a placeholder on the wrong PHP version, secrets are un-rotated, and no
live check could be performed. **Honest status: NO-GO until a correct host is
provisioned and verified with real evidence.**
